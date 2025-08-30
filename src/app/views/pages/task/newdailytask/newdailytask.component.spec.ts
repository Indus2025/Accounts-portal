import { ComponentFixture, TestBed } from '@angular/core/testing';

import { NewdailytaskComponent } from './newdailytask.component';

describe('NewdailytaskComponent', () => {
  let component: NewdailytaskComponent;
  let fixture: ComponentFixture<NewdailytaskComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ NewdailytaskComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(NewdailytaskComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
