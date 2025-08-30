import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AttachlistComponent } from './attachlist.component';

describe('AttachlistComponent', () => {
  let component: AttachlistComponent;
  let fixture: ComponentFixture<AttachlistComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AttachlistComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AttachlistComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
