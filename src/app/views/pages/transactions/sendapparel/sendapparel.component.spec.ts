import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SendapparelComponent } from './sendapparel.component';

describe('SendapparelComponent', () => {
  let component: SendapparelComponent;
  let fixture: ComponentFixture<SendapparelComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ SendapparelComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(SendapparelComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
